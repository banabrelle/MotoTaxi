@extends('layouts.app')
@section('title', 'Utilisateurs')

@section('content')
<h4 class="mb-3">Utilisateurs</h4>

<form class="row g-2 mb-3" method="GET" action="{{ route('admin.users.index') }}">
    <div class="col-md-4"><input class="form-control" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nom, prénom ou téléphone"></div>
    <div class="col-md-3">
        <select class="form-select" name="role">
            <option value="">Tous les rôles</option>
            @foreach(['client' => 'Clients', 'conducteur' => 'Conducteurs', 'administrateur' => 'Administrateurs'] as $v => $l)
                <option value="{{ $v }}" {{ ($filters['role'] ?? '') === $v ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select class="form-select" name="status">
            <option value="">Tous les statuts</option>
            <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>Actifs</option>
            <option value="suspended" {{ ($filters['status'] ?? '') === 'suspended' ? 'selected' : '' }}>Suspendus</option>
        </select>
    </div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Filtrer</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Nom</th><th>Téléphone</th><th>Rôle</th><th>Inscrit le</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            @forelse($users as $u)
                <tr>
                    <td>{{ $u->fullName() }}</td>
                    <td>{{ $u->phone }}</td>
                    <td class="text-capitalize">{{ $u->role }}</td>
                    <td>@dt($u->created_at, 'd/m/Y')</td>
                    <td><span class="badge text-bg-{{ $u->isActive() ? 'success' : 'danger' }}">{{ $u->isActive() ? 'Actif' : 'Suspendu' }}</span></td>
                    <td class="text-end">
                        @if(! $u->isAdmin())
                            <form method="POST" action="{{ route($u->isActive() ? 'admin.users.suspend' : 'admin.users.reactivate', $u->sid()) }}"
                                  onsubmit="return confirm('Confirmer cette action ?')">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm {{ $u->isActive() ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $u->isActive() ? 'Suspendre' : 'Réactiver' }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Aucun utilisateur.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
