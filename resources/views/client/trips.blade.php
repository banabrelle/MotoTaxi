@extends('layouts.app')
@section('title', 'Mes courses')

@php
    $statusLabels = ['accepted' => ['Acceptée', 'info'], 'in_progress' => ['En cours', 'primary'], 'completed' => ['Terminée', 'success'], 'cancelled' => ['Annulée', 'secondary']];
@endphp

@section('content')
<h4 class="mb-3">Mes courses</h4>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Date</th><th>Trajet</th><th>Conducteur</th><th class="text-end">Prix</th><th>Statut</th><th></th></tr>
            </thead>
            <tbody>
            @forelse($trips as $trip)
                <tr>
                    <td class="text-nowrap">@dt($trip->requested_at)</td>
                    <td>{{ $trip->pickup['label'] ?? '' }} <i class="bi bi-arrow-right small"></i> {{ $trip->destination['label'] ?? '' }}</td>
                    <td>{{ $trip->driver_name_snapshot }}</td>
                    <td class="text-end text-nowrap">@money($trip->final_price ?? $trip->estimated_price)</td>
                    <td><span class="badge text-bg-{{ $statusLabels[$trip->status][1] ?? 'secondary' }}">{{ $statusLabels[$trip->status][0] ?? $trip->status }}</span></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('client.trips.show', $trip->sid()) }}">
                            {{ $trip->status === 'completed' && ! in_array($trip->sid(), $rated, true) ? 'Noter' : 'Détails' }}
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Aucune course pour le moment.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $trips->links() }}</div>
@endsection
