@extends('layouts.app')
@section('title', 'Conducteurs')

@section('content')
<h4 class="mb-3">Profils conducteurs</h4>

<div class="btn-group mb-3">
    @foreach([null => 'Tous', 'pending' => 'En attente', 'validated' => 'Validés', 'rejected' => 'Refusés'] as $v => $l)
        <a class="btn btn-outline-primary {{ ($filters['status'] ?? '') === (string) $v ? 'active' : '' }}"
           href="{{ route('admin.drivers.index', $v ? ['status' => $v] : []) }}">{{ $l }}</a>
    @endforeach
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Conducteur</th><th>Permis</th><th>Moto</th><th>Note</th><th>Validation</th><th></th></tr></thead>
            <tbody>
            @forelse($drivers as $d)
                @php $u = $users->get($d->user_id); $moto = $d->motorcycle ?? []; @endphp
                <tr>
                    <td>{{ $u?->fullName() }}<div class="small text-muted">{{ $u?->phone }}</div></td>
                    <td>{{ $d->license_number }}</td>
                    <td>{{ $moto['brand'] ?? '' }} {{ $moto['model'] ?? '' }}<div class="small text-muted">{{ $moto['registration'] ?? '' }}</div></td>
                    <td>{{ $d->ratings_count ? number_format($d->rating_average, 1) . ' (' . $d->ratings_count . ')' : '—' }}</td>
                    <td><span class="badge text-bg-{{ $d->verification_status === 'validated' ? 'success' : ($d->verification_status === 'rejected' ? 'danger' : 'warning') }}">{{ $d->verification_status }}</span></td>
                    <td class="text-end text-nowrap">
                        @if($d->verification_status !== 'validated')
                            <form class="d-inline" method="POST" action="{{ route('admin.drivers.validate', $d->sid()) }}">@csrf @method('PATCH')
                                <button class="btn btn-sm btn-success">Valider</button></form>
                        @endif
                        @if($d->verification_status !== 'rejected')
                            <form class="d-inline" method="POST" action="{{ route('admin.drivers.reject', $d->sid()) }}" onsubmit="return confirm('Refuser ce conducteur ?')">@csrf @method('PATCH')
                                <button class="btn btn-sm btn-outline-danger">Refuser</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Aucun conducteur.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $drivers->links() }}</div>
@endsection
