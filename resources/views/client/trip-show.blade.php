@extends('layouts.app')
@section('title', 'Détail de la course')

@section('content')
@php $moto = $trip->motorcycle_snapshot ?? []; @endphp
<div class="row justify-content-center">
    <div class="col-lg-8">
        <a href="{{ route('client.trips.index') }}" class="small">&larr; Mes courses</a>

        <div class="card mt-2 mb-3">
            <div class="card-header">Course du @dt($trip->requested_at)</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Départ</dt><dd class="col-sm-8">{{ $trip->pickup['label'] ?? '' }}
                        @if($trip->pickup_neighborhood_snapshot) <span class="badge text-bg-light">{{ $trip->pickup_neighborhood_snapshot['name'] }}</span>@endif</dd>
                    <dt class="col-sm-4">Destination</dt><dd class="col-sm-8">{{ $trip->destination['label'] ?? '' }}
                        @if($trip->destination_neighborhood_snapshot) <span class="badge text-bg-light">{{ $trip->destination_neighborhood_snapshot['name'] }}</span>@endif</dd>
                    <dt class="col-sm-4">Conducteur</dt><dd class="col-sm-8">{{ $trip->driver_name_snapshot }} · {{ $moto['brand'] ?? '' }} {{ $moto['model'] ?? '' }} ({{ $moto['registration'] ?? '' }})</dd>
                    <dt class="col-sm-4">Statut</dt><dd class="col-sm-8">{{ $trip->status }}</dd>
                    <dt class="col-sm-4">Prix</dt><dd class="col-sm-8">@money($trip->final_price ?? $trip->estimated_price)
                        <span class="text-muted small">({{ $trip->payment_method === 'cash' ? 'espèces' : 'Mobile Money' }}, {{ $trip->payment_status === 'paid' ? 'payé' : 'non payé' }})</span></dd>
                    <dt class="col-sm-4">Démarrée</dt><dd class="col-sm-8">@dt($trip->started_at)</dd>
                    <dt class="col-sm-4">Terminée</dt><dd class="col-sm-8">@dt($trip->completed_at)</dd>
                </dl>
            </div>
        </div>

        @if($trip->status === 'completed')
            <div class="card">
                <div class="card-header">Votre évaluation</div>
                <div class="card-body">
                    @if($rating)
                        <div class="fs-4">
                            @for($i = 1; $i <= 5; $i++)<i class="bi bi-star{{ $i <= $rating->score ? '-fill' : '' }} star"></i>@endfor
                        </div>
                        @if($rating->comment)<p class="mb-0">« {{ $rating->comment }} »</p>@endif
                        <p class="text-muted small mb-0 mt-2">Vous avez déjà noté cette course.</p>
                    @else
                        <form method="POST" action="{{ route('client.trips.rate', $trip->sid()) }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label d-block">Note</label>
                                @for($i = 1; $i <= 5; $i++)
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="score" id="s{{ $i }}" value="{{ $i }}" {{ old('score') == $i ? 'checked' : '' }} required>
                                        <label class="form-check-label" for="s{{ $i }}">{{ $i }} <i class="bi bi-star-fill star"></i></label>
                                    </div>
                                @endfor
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="comment">Commentaire <span class="text-muted">(facultatif)</span></label>
                                <textarea class="form-control" id="comment" name="comment" rows="3" maxlength="500">{{ old('comment') }}</textarea>
                            </div>
                            <button class="btn btn-warning" type="submit">Envoyer ma note</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
