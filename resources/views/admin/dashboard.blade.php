@extends('layouts.app')
@section('title', 'Statistiques')

@section('content')
@php
    $maxDay = max(1, collect($stats['daily'])->max('total') ?: 1);
    $labels = ['accepted' => 'Acceptées', 'in_progress' => 'En cours', 'completed' => 'Terminées', 'cancelled' => 'Annulées'];
@endphp

<h4 class="mb-3">Statistiques d'activité</h4>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card stat-card"><div class="card-body">
        <div class="label">Revenu total (courses terminées)</div><div class="value">@money($stats['revenue_total'])</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><div class="card-body">
        <div class="label">Revenu d'aujourd'hui (Douala)</div><div class="value">@money($stats['today']['total'])</div>
        <div class="label">{{ $stats['today']['count'] }} course(s)</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><div class="card-body">
        <div class="label">Clients / Conducteurs</div><div class="value">{{ $stats['users']['clients'] }} / {{ $stats['users']['drivers'] }}</div>
        <div class="label">{{ $stats['users']['suspended'] }} compte(s) suspendu(s)</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><div class="card-body">
        <div class="label">Conducteurs validés</div><div class="value">{{ $stats['drivers_validated'] }}</div>
        <div class="label">
            @if($stats['drivers_pending'] > 0)
                <a href="{{ route('admin.drivers.index', ['status' => 'pending']) }}">{{ $stats['drivers_pending'] }} en attente de validation</a>
            @else aucun en attente @endif
        </div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-header">Courses par statut ({{ $stats['trips_total'] }})</div>
            <ul class="list-group list-group-flush">
                @foreach($labels as $key => $label)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $label }}</span><strong>{{ $stats['trips_by_status'][$key] ?? 0 }}</strong></li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card h-100"><div class="card-header">Revenus par jour (14 derniers jours)</div>
            <div class="card-body">
                @forelse($stats['daily'] as $row)
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small">
                            <span>{{ \Carbon\Carbon::parse($row['day'])->translatedFormat('D d/m') }} · {{ $row['count'] }} course(s)</span>
                            <strong>@money($row['total'])</strong>
                        </div>
                        <div class="bar-track"><div class="bar-fill" style="width: {{ round($row['total'] / $maxDay * 100) }}%"></div></div>
                    </div>
                @empty
                    <p class="text-muted mb-0">Aucune course terminée sur la période.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card"><div class="card-header">Courses terminées par quartier (départ et arrivée)</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead class="table-light"><tr><th>Quartier</th><th class="text-end">Départs</th><th class="text-end">Arrivées</th></tr></thead>
                    <tbody>
                    @forelse($stats['by_neighborhood'] as $row)
                        <tr><td>{{ $row['name'] }}</td><td class="text-end">{{ $row['departures'] }}</td><td class="text-end">{{ $row['arrivals'] }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">Pas encore de données.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
