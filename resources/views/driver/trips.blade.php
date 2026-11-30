@extends('layouts.app')
@section('title', 'Historique et revenus')

@section('content')
@php $maxDay = max(1, collect($daily)->max('total') ?: 1); @endphp
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Revenu journalier (14 derniers jours, heure de Douala)</div>
            <div class="card-body">
                @forelse($daily as $row)
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small">
                            <span>{{ \Carbon\Carbon::parse($row['day'])->translatedFormat('D d/m/Y') }} · {{ $row['count'] }} course(s)</span>
                            <strong>@money($row['total'])</strong>
                        </div>
                        <div class="bar-track"><div class="bar-fill" style="width: {{ round($row['total'] / $maxDay * 100) }}%"></div></div>
                    </div>
                @empty
                    <p class="text-muted mb-0">Aucune course terminée sur cette période.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Courses terminées</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>Date</th><th>Client</th><th>Trajet</th><th class="text-end">Prix</th><th>Paiement</th></tr></thead>
                    <tbody>
                    @forelse($trips as $trip)
                        <tr>
                            <td class="text-nowrap">@dt($trip->completed_at)</td>
                            <td>{{ $trip->client_name_snapshot }}</td>
                            <td class="small">{{ $trip->pickup['label'] ?? '' }} → {{ $trip->destination['label'] ?? '' }}</td>
                            <td class="text-end text-nowrap">@money($trip->final_price)</td>
                            <td><span class="badge text-bg-{{ $trip->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $trip->payment_status === 'paid' ? 'Payé' : 'Non payé' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Aucune course terminée.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $trips->links() }}</div>
    </div>
</div>
@endsection
